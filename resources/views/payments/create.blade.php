@php($received = $direction === 'received')
<x-layouts.app title="{{ __($received ? 'Receive a payment' : 'Record a payment') }} — Bijak">
    <a href="{{ route('payments.index', ['direction' => $direction]) }}" class="text-sm text-teal-700 hover:underline">← {{ __($received ? 'Payments received' : 'Payments made') }}</a>
    <h1 class="mt-2 text-2xl font-semibold">{{ __($received ? 'Receive a payment' : 'Record a payment made') }}</h1>
    @if ($bill)
        <p class="mt-1 text-sm text-slate-600">{{ __('Against bill #:n (:name). Still owed: Rs :owed.', ['n' => $bill->number, 'name' => $bill->buyer_name ?: __('Cash customer'), 'owed' => $owed]) }}</p>
    @elseif ($purchase)
        <p class="mt-1 text-sm text-slate-600">{{ __('Against purchase bill :n from :name. Still owed: Rs :owed.', ['n' => $purchase->bill_number, 'name' => $purchase->supplier_name, 'owed' => $owed]) }}</p>
    @else
        <p class="mt-1 text-sm text-slate-600">{{ __($received ? 'To receive against a particular bill, open that bill and press “Receive payment”.' : 'To pay a particular purchase, open Purchases and press “Pay”.') }}</p>
    @endif
    <form method="POST" action="{{ route('payments.store') }}" class="mt-6 grid max-w-2xl gap-4 sm:grid-cols-2">
        @csrf
        <input type="hidden" name="direction" value="{{ $direction }}">
        @if ($bill)<input type="hidden" name="document_id" value="{{ $bill->id }}">@endif
        @if ($purchase)<input type="hidden" name="purchase_id" value="{{ $purchase->id }}">@endif
        @unless ($bill || $purchase)
            <x-field name="party_name" :label="__($received ? 'Received from' : 'Paid to')" required autocomplete="off" />
            <x-field name="party_pan" :label="__('PAN (optional)')" inputmode="numeric" maxlength="9" autocomplete="off" />
        @endunless
        <div>
            <label for="amount" class="block text-sm font-medium text-slate-700">{{ __('Amount (Rs)') }}</label>
            <input id="amount" name="amount" value="{{ old('amount', ($bill || $purchase) ? $owed : '') }}" required inputmode="decimal" autocomplete="off"
                @error('amount') aria-invalid="true" aria-describedby="amount-error" @enderror
                class="mt-1 block w-full rounded-md border px-3 py-2 text-base {{ $errors->has('amount') ? 'border-red-500' : 'border-slate-300' }}">
            @error('amount')
                <p id="amount-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="paid_on_bs" class="block text-sm font-medium text-slate-700">{{ __('Date (BS)') }}</label>
            <input id="paid_on_bs" name="paid_on_bs" value="{{ old('paid_on_bs', $todayBs) }}" required inputmode="numeric" autocomplete="off" placeholder="2083-09-08" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-base">
        </div>
        <div>
            <label for="mode" class="block text-sm font-medium text-slate-700">{{ __('How') }}</label>
            <select id="mode" name="mode" class="mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-base">
                @foreach (\App\Models\Payment::MODES as $value => $label)
                    <option value="{{ $value }}" @selected(old('mode', 'cash') === $value)>{{ __($label) }}</option>
                @endforeach
            </select>
        </div>
        <x-field name="reference" :label="__('Cheque or transaction no (optional)')" autocomplete="off" />
        <div class="sm:col-span-2"><x-field name="note" :label="__('Note (optional)')" autocomplete="off" /></div>
        <div class="sm:col-span-2"><button class="rounded-md bg-teal-700 px-5 py-2.5 text-base font-semibold text-white hover:bg-teal-800">{{ __($received ? 'Save and show receipt' : 'Save payment') }}</button></div>
    </form>
</x-layouts.app>
