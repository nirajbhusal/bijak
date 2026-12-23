@php
    $oldLines = array_values(old('lines', [['description' => '', 'quantity' => '1', 'rate' => '', 'discount' => '', 'tax_category' => 'taxable']]));
    $input = 'block w-full rounded-md border border-slate-300 px-2.5 py-2 text-base focus:border-teal-600 focus:outline-none focus:ring-1 focus:ring-teal-600';
@endphp
<x-layouts.app :title="__('New bill').' — Bijak'">
    <h1 class="text-2xl font-semibold">{{ __('New bill') }}</h1>

    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc">
                @foreach (array_unique($errors->all()) as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('bills.store') }}" class="mt-6 flex flex-col gap-6" data-bill-form data-vat="{{ $vatRegistered ? 1 : 0 }}" data-items='@json($items)' data-customers='@json($customers)'>
        <datalist id="saved-items">@foreach ($items as $item)<option value="{{ $item->name }}">@endforeach</datalist>
        <datalist id="saved-customers">@foreach ($customers as $customer)<option value="{{ $customer->name }}">@endforeach</datalist>
        @csrf

        <section class="rounded-lg border border-slate-200 bg-white p-4 sm:p-6">
            <div class="flex flex-wrap items-baseline justify-between gap-2"><h2 class="font-semibold">{{ __('Items') }}</h2><a href="{{ route('items.index') }}" class="text-sm text-teal-700 hover:underline">{{ __('Saved items') }}</a></div>
            <div class="mt-3 hidden gap-2 text-xs font-medium text-slate-600 sm:grid sm:grid-cols-[1fr_5rem_7rem_6rem_8rem_7rem_2rem]">
                <span>{{ __('Item') }}</span><span>{{ __('Qty') }}</span><span>{{ __('Rate (Rs)') }}</span><span>{{ __('Discount') }}</span><span>{{ __('Tax') }}</span><span class="text-right">{{ __('Amount') }}</span><span></span>
            </div>
            <div class="mt-1 flex flex-col gap-3 sm:gap-2" data-lines>
                @foreach ($oldLines as $i => $line)
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-[1fr_5rem_7rem_6rem_8rem_7rem_2rem] sm:items-center" data-line>
                        <input name="lines[{{ $i }}][description]" value="{{ $line['description'] ?? '' }}" aria-label="{{ __('Item name') }}" placeholder="{{ __('Item name or code') }}" list="saved-items" autocomplete="off" data-desc class="{{ $input }} col-span-2 sm:col-span-1" required @if ($loop->first) autofocus @endif>
                        <input name="lines[{{ $i }}][quantity]" value="{{ $line['quantity'] ?? '1' }}" aria-:label="__('Quantity')" placeholder="{{ __('Qty') }}" inputmode="decimal" class="{{ $input }}" data-qty required>
                        <input name="lines[{{ $i }}][rate]" value="{{ $line['rate'] ?? '' }}" aria-:label="__('Rate')" placeholder="{{ __('Rate') }}" inputmode="decimal" class="{{ $input }}" data-rate required>
                        <input name="lines[{{ $i }}][discount]" value="{{ $line['discount'] ?? '' }}" aria-:label="__('Discount')" placeholder="{{ __('Discount') }}" inputmode="decimal" class="{{ $input }}" data-discount>
                        <select name="lines[{{ $i }}][tax_category]" aria-:label="__('Tax')" class="{{ $input }}" data-tax>
                            @if ($vatRegistered)
                                <option value="taxable" @selected(($line['tax_category'] ?? '') === 'taxable')>{{ __('VAT 13%') }}</option>
                            @endif
                            <option value="exempt" @selected(($line['tax_category'] ?? '') === 'exempt')>{{ __('Exempt') }}</option>
                            <option value="zero_rated" @selected(($line['tax_category'] ?? '') === 'zero_rated')>{{ __('Zero rated') }}</option>
                        </select>
                        <span class="self-center text-right font-medium tabular-nums" data-amount>0.00</span>
                        <button type="button" data-remove aria-:label="__('Remove item')" class="col-span-2 justify-self-end rounded-md px-2 py-1 text-slate-500 hover:bg-slate-100 hover:text-red-600 sm:col-span-1">✕</button>
                    </div>
                @endforeach
            </div>
            <button type="button" data-add class="mt-3 rounded-md border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-100">{{ __('+ Add item') }}</button>
        </section>

        <div class="grid gap-6 sm:grid-cols-2">
            <section class="rounded-lg border border-slate-200 bg-white p-4 sm:p-6">
                <h2 class="font-semibold">{{ __('Customer') }} <span class="font-normal text-slate-500">{{ __('(optional)') }}</span></h2>
                <div class="mt-3 flex flex-col gap-4">
                    <x-field name="buyer_name" :label="__('Name')" list="saved-customers" autocomplete="off" />
                    <x-field name="buyer_pan" :label="__('PAN')" :hint="__('9 digits, if the customer wants it on the bill')" inputmode="numeric" maxlength="9" />
                    <x-field name="buyer_address" :label="__('Address')" autocomplete="off" />
                    @if ($vatRegistered && $abbreviatedLimit !== null)
                        <div>
                            <label class="flex items-start gap-2 text-sm">
                                <input type="checkbox" name="abbreviated" value="1" @checked(old('abbreviated')) class="mt-1 size-4 rounded border-slate-400 text-teal-700"
                                    @error('abbreviated') aria-invalid="true" @enderror>
                                <span><span class="font-medium text-slate-700">{{ __('Abbreviated tax invoice') }}</span><br><span class="text-xs text-slate-500">{{ __('For a retail sale of up to Rs :limit to a customer without a PAN. VAT is included in the total, not shown separately.', ['limit' => number_format((float) $abbreviatedLimit)]) }}</span></span>
                            </label>
                        </div>
                    @endif
                    <div>
                        <label for="payment_mode" class="block text-sm font-medium text-slate-700">{{ __('Payment') }}</label>
                        <select id="payment_mode" name="payment_mode" class="{{ $input }} mt-1">
                            @foreach (['cash' => 'Cash', 'wallet' => 'eSewa / Khalti / QR', 'card' => 'Card', 'bank' => 'Bank transfer', 'credit' => 'Credit (उधारो)'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('payment_mode', 'cash') === $value)>{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2" data-digital hidden>
                        <x-field name="payment_reference" :label="__('Transaction no')" :hint="__('From the wallet, QR or card slip.')" autocomplete="off" />
                        <x-field name="payer_id" :label="__('Customer’s wallet ID (optional)')" autocomplete="off" />
                    </div>
                </div>
            </section>

            <section class="flex flex-col rounded-lg border border-slate-200 bg-white p-4 sm:p-6">
                <h2 class="font-semibold">{{ __('Total') }}</h2>
                <dl class="mt-3 flex flex-col gap-1.5 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-600">{{ __('Taxable amount') }}</dt><dd class="tabular-nums" data-total="taxable">0.00</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-600">{{ __('Non-taxable amount') }}</dt><dd class="tabular-nums" data-total="nontaxable">0.00</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-600">{{ __('VAT 13%') }}</dt><dd class="tabular-nums" data-total="vat">0.00</dd></div>
                    <div class="mt-2 flex justify-between border-t border-slate-200 pt-3 text-xl font-semibold"><dt>{{ __('Rs') }}</dt><dd class="tabular-nums" data-total="grand">0.00</dd></div>
                </dl>
                <p class="mt-3 text-xs text-slate-500">{{ __('Once issued, a bill cannot be edited or deleted. Mistakes are corrected with a credit note.') }}</p>
                <button class="mt-4 rounded-md bg-teal-700 px-4 py-3 text-base font-semibold text-white hover:bg-teal-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2">{{ __('Issue bill') }}</button>
            </section>
        </div>
    </form>
</x-layouts.app>
