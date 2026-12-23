<x-layouts.app :title="__('Enter a purchase').' — Bijak'">
    <a href="{{ route('purchases.index') }}" class="text-sm text-teal-700 hover:underline">{{ __('← Purchases') }}</a>
    <h1 class="mt-2 text-2xl font-semibold">{{ __('Enter a purchase') }} <span class="text-base font-normal text-slate-500">· खरिद विवरण</span></h1>
    <p class="mt-1 text-sm text-slate-600">{{ __('Copy the figures from the supplier’s bill.') }}</p>
    <form method="POST" action="{{ route('purchases.store') }}" class="mt-6 grid max-w-2xl gap-4 sm:grid-cols-2">
        @csrf
        <div class="sm:col-span-2"><x-field name="supplier_name" :label="__('Supplier name')" required autocomplete="off" /></div>
        <x-field name="supplier_pan" :label="__('Supplier PAN')" :hint="__('9 digits. Needed to claim the VAT.')" inputmode="numeric" maxlength="9" autocomplete="off" />
        <x-field name="bill_number" :label="__('Supplier’s bill number')" required autocomplete="off" />
        <div>
            <label for="bill_date_bs" class="block text-sm font-medium text-slate-700">{{ __('Bill date (BS)') }}</label>
            <input id="bill_date_bs" name="bill_date_bs" value="{{ old('bill_date_bs', $todayBs) }}" required inputmode="numeric" autocomplete="off" placeholder="2083-09-08" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-base">
            <p class="mt-1 text-xs text-slate-500">{{ __('Year-month-day in Bikram Sambat.') }}</p>
        </div>
        <div></div>
        @if ($vatRegistered)
            <x-field name="taxable_amount" :label="__('Taxable amount (Rs)')" inputmode="decimal" autocomplete="off" />
            <x-field name="vat_amount" :label="__('VAT (Rs)')" inputmode="decimal" autocomplete="off" />
        @endif
        <x-field name="exempt_amount" :label="__($vatRegistered ? 'Non-taxable amount (Rs)' : 'Amount (Rs)')" inputmode="decimal" autocomplete="off" />
        <div class="sm:col-span-2"><x-field name="note" :label="__('Note (optional)')" autocomplete="off" /></div>
        <div class="sm:col-span-2"><button class="rounded-md bg-teal-700 px-5 py-2.5 text-base font-semibold text-white hover:bg-teal-800">{{ __('Save purchase') }}</button></div>
    </form>
</x-layouts.app>
