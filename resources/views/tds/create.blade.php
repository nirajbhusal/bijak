@php($input = 'mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-base')
<x-layouts.app :title="__('New TDS certificate').' — Bijak'">
    <a href="{{ route('tds.index') }}" class="text-sm text-teal-700 hover:underline">{{ __('← TDS certificates') }}</a>
    <h1 class="mt-2 text-2xl font-semibold">{{ __('New TDS certificate') }} <span class="text-base font-normal text-slate-500">· करकट्टी प्रमाणपत्र</span></h1>
    <p class="mt-1 max-w-2xl text-sm text-slate-600">{{ __('For tax you held back from a payment. The rate shown for each kind of payment is only a starting point; rates change and depend on who is paid, so check it and change it if needed.') }}</p>
    <form method="POST" action="{{ route('tds.store') }}" class="mt-6 grid max-w-2xl gap-4 sm:grid-cols-2">
        @csrf
        @if ($payment)<input type="hidden" name="payment_id" value="{{ $payment->id }}">@endif
        <div>
            <label for="payee_name" class="block text-sm font-medium text-slate-700">{{ __('Paid to') }}</label>
            <input id="payee_name" name="payee_name" value="{{ old('payee_name', $payment?->party_name) }}" required autocomplete="off" class="{{ $input }}">
            @error('payee_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="payee_pan" class="block text-sm font-medium text-slate-700">{{ __('Payee’s PAN') }}</label>
            <input id="payee_pan" name="payee_pan" value="{{ old('payee_pan', $payment?->party_pan) }}" required inputmode="numeric" maxlength="9" autocomplete="off" class="{{ $input }}" @error('payee_pan') aria-invalid="true" aria-describedby="payee_pan-error" @enderror>
            @error('payee_pan')<p id="payee_pan-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="sm:col-span-2"><x-field name="payee_address" :label="__('Payee’s address (optional)')" autocomplete="off" /></div>
        <div>
            <label for="payment_type" class="block text-sm font-medium text-slate-700">{{ __('Kind of payment') }}</label>
            <select id="payment_type" name="payment_type" class="{{ $input }}" onchange="document.getElementById('rate').value = this.selectedOptions[0].dataset.rate">
                @foreach ($types as $key => $type)
                    <option value="{{ $key }}" data-rate="{{ $type['rate'] }}" @selected(old('payment_type', array_key_first($types)) === $key)>{{ __($type['label']) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="rate" class="block text-sm font-medium text-slate-700">{{ __('TDS rate (%)') }}</label>
            <input id="rate" name="rate" value="{{ old('rate', $types[array_key_first($types)]['rate']) }}" required inputmode="decimal" autocomplete="off" class="{{ $input }}" @error('rate') aria-invalid="true" aria-describedby="rate-error" @enderror>
            @error('rate')<p id="rate-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="payment_amount" class="block text-sm font-medium text-slate-700">{{ __('Payment amount before TDS (Rs)') }}</label>
            <input id="payment_amount" name="payment_amount" value="{{ old('payment_amount') }}" required inputmode="decimal" autocomplete="off" class="{{ $input }}" aria-describedby="payment_amount-hint">
            <p id="payment_amount-hint" class="mt-1 text-xs text-slate-500">{{ __('Without VAT. The TDS is worked out from this.') }}</p>
            @error('payment_amount')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="paid_on_bs" class="block text-sm font-medium text-slate-700">{{ __('Payment date (BS)') }}</label>
            <input id="paid_on_bs" name="paid_on_bs" value="{{ old('paid_on_bs', $payment?->paid_on_bs ?? $todayBs) }}" required inputmode="numeric" autocomplete="off" placeholder="2083-09-08" class="{{ $input }}" @error('paid_on_bs') aria-invalid="true" aria-describedby="paid_on_bs-error" @enderror>
            @error('paid_on_bs')<p id="paid_on_bs-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <x-field name="deposit_reference" :label="__('Tax deposit voucher no (optional)')" :hint="__('If the TDS has already been deposited.')" autocomplete="off" />
        <x-field name="deposited_on_bs" :label="__('Deposit date, BS (optional)')" inputmode="numeric" placeholder="2083-09-25" autocomplete="off" />
        <div class="sm:col-span-2"><button class="rounded-md bg-teal-700 px-5 py-2.5 text-base font-semibold text-white hover:bg-teal-800">{{ __('Issue certificate') }}</button></div>
    </form>
</x-layouts.app>
