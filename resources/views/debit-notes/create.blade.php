@php($input = 'block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-base')
<x-layouts.app title="Debit note for bill #{{ $bill->number }} — Bijak">
    <a href="{{ route('bills.show', $bill) }}" class="text-sm text-teal-700 hover:underline">{{ __('← Back to bill #:n', ['n' => $bill->number]) }}</a>
    <h1 class="mt-2 text-2xl font-semibold">{{ __('Debit note for bill #:n', ['n' => $bill->number]) }}</h1>
    <p class="mt-1 max-w-2xl text-sm text-slate-600">{{ __('Use this when the bill charged too little: a higher price, or something left off. The original bill is not changed; the extra amount gets its own numbered note. Customer: :name.', ['name' => $bill->buyer_name ?: __('Cash customer')]) }}</p>

    <form method="POST" action="{{ route('debit-notes.store', $bill) }}" class="mt-6 flex max-w-3xl flex-col gap-5">
        @csrf
        @error('lines')
            <p role="alert" class="rounded-md bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</p>
        @enderror
        <fieldset class="rounded-lg border border-slate-200 bg-white p-4">
            <legend class="px-1 text-sm font-medium text-slate-700">{{ __('Extra charges (fill in only the rows you need)') }}</legend>
            @for ($i = 0; $i < 3; $i++)
                <div class="mt-3 grid gap-3 sm:grid-cols-12">
                    <div class="sm:col-span-5">
                        <label for="desc-{{ $i }}" class="block text-sm text-slate-700">{{ __('Description') }}</label>
                        <input id="desc-{{ $i }}" name="lines[{{ $i }}][description]" value="{{ old("lines.$i.description") }}" autocomplete="off" class="{{ $input }} mt-1">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="qty-{{ $i }}" class="block text-sm text-slate-700">{{ __('Quantity') }}</label>
                        <input id="qty-{{ $i }}" name="lines[{{ $i }}][quantity]" value="{{ old("lines.$i.quantity", '1') }}" inputmode="decimal" autocomplete="off" class="{{ $input }} mt-1 text-right">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="rate-{{ $i }}" class="block text-sm text-slate-700">{{ __('Amount each (Rs)') }}</label>
                        <input id="rate-{{ $i }}" name="lines[{{ $i }}][rate]" value="{{ old("lines.$i.rate") }}" inputmode="decimal" autocomplete="off" class="{{ $input }} mt-1 text-right">
                    </div>
                    <div class="sm:col-span-3">
                        @if ($vatRegistered)
                            <label for="tax-{{ $i }}" class="block text-sm text-slate-700">{{ __('Tax') }}</label>
                            <select id="tax-{{ $i }}" name="lines[{{ $i }}][tax_category]" class="{{ $input }} mt-1">
                                @foreach (['taxable' => 'VAT 13%', 'exempt' => 'Exempt', 'zero_rated' => 'Zero rated'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old("lines.$i.tax_category", 'taxable') === $value)>{{ __($label) }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="hidden" name="lines[{{ $i }}][tax_category]" value="exempt">
                        @endif
                    </div>
                </div>
                @foreach (['quantity', 'rate'] as $field)
                    @error("lines.$i.$field")
                        <p class="mt-1 text-sm text-red-700">{{ __($field === 'rate' ? 'Row :n: enter a valid amount.' : 'Row :n: enter a valid quantity.', ['n' => $i + 1]) }}</p>
                    @enderror
                @endforeach
            @endfor
        </fieldset>
        <div>
            <label for="reason" class="block text-sm font-medium text-slate-700">{{ __('Reason') }}</label>
            <input id="reason" name="reason" value="{{ old('reason') }}" required maxlength="255" autocomplete="off" class="{{ $input }} mt-1" @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror>
            @error('reason')
                <p id="reason-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>
        <div><button class="rounded-md bg-teal-700 px-5 py-2.5 text-base font-semibold text-white hover:bg-teal-800">{{ __('Issue debit note') }}</button></div>
    </form>
</x-layouts.app>
