@php($input = 'mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-base')
<x-layouts.app :title="__('New challan').' — Bijak'">
    <a href="{{ route('challans.index') }}" class="text-sm text-teal-700 hover:underline">{{ __('← Challans') }}</a>
    <h1 class="mt-2 text-2xl font-semibold">{{ __('New challan') }} <span class="text-base font-normal text-slate-500">· चलान</span></h1>
    <p class="mt-1 max-w-2xl text-sm text-slate-600">{{ __('A challan travels with goods that leave before their bill is issued. It lists what was sent, without prices. It is not a bill: issue the bill separately.') }}</p>
    <form method="POST" action="{{ route('challans.store') }}" class="mt-6 flex max-w-3xl flex-col gap-5">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="party_name" :label="__('Sent to')" required autocomplete="off" />
            <x-field name="party_pan" :label="__('Their PAN (optional)')" inputmode="numeric" maxlength="9" autocomplete="off" />
            <div class="sm:col-span-2"><x-field name="destination" :label="__('Delivery address')" required autocomplete="off" /></div>
            <x-field name="vehicle_number" :label="__('Vehicle number (optional)')" autocomplete="off" />
            <x-field name="carrier" :label="__('Driver or transporter (optional)')" autocomplete="off" />
            <div>
                <label for="dispatched_on_bs" class="block text-sm font-medium text-slate-700">{{ __('Dispatch date (BS)') }}</label>
                <input id="dispatched_on_bs" name="dispatched_on_bs" value="{{ old('dispatched_on_bs', $todayBs) }}" required inputmode="numeric" autocomplete="off" placeholder="2083-09-08" class="{{ $input }}">
            </div>
            <x-field name="note" :label="__('Note (optional)')" autocomplete="off" />
        </div>
        @error('lines')
            <p role="alert" class="rounded-md bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</p>
        @enderror
        <fieldset class="rounded-lg border border-slate-200 bg-white p-4">
            <legend class="px-1 text-sm font-medium text-slate-700">{{ __('Goods sent (fill in only the rows you need)') }}</legend>
            @for ($i = 0; $i < 6; $i++)
                <div class="mt-3 grid grid-cols-12 gap-3">
                    <div class="col-span-12 sm:col-span-7">
                        <label for="desc-{{ $i }}" class="block text-sm text-slate-700">{{ __('Item :n', ['n' => $i + 1]) }}</label>
                        <input id="desc-{{ $i }}" name="lines[{{ $i }}][description]" value="{{ old("lines.$i.description") }}" autocomplete="off" class="{{ $input }}">
                    </div>
                    <div class="col-span-6 sm:col-span-3">
                        <label for="qty-{{ $i }}" class="block text-sm text-slate-700">{{ __('Quantity') }}</label>
                        <input id="qty-{{ $i }}" name="lines[{{ $i }}][quantity]" value="{{ old("lines.$i.quantity") }}" inputmode="decimal" autocomplete="off" class="{{ $input }} text-right">
                    </div>
                    <div class="col-span-6 sm:col-span-2">
                        <label for="unit-{{ $i }}" class="block text-sm text-slate-700">{{ __('Unit') }}</label>
                        <input id="unit-{{ $i }}" name="lines[{{ $i }}][unit]" value="{{ old("lines.$i.unit") }}" autocomplete="off" placeholder="pcs" class="{{ $input }}">
                    </div>
                </div>
                @error("lines.$i.quantity")
                    <p class="mt-1 text-sm text-red-700">{{ __('Item :n', ['n' => $i + 1]) }}: {{ $message }}</p>
                @enderror
            @endfor
        </fieldset>
        <div><button class="rounded-md bg-teal-700 px-5 py-2.5 text-base font-semibold text-white hover:bg-teal-800">{{ __('Issue challan') }}</button></div>
    </form>
</x-layouts.app>
