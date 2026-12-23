<x-layouts.app :title="__('Set up your business').' — Bijak'">
    <div class="mx-auto max-w-3xl">
        <h1 class="text-2xl font-semibold">{{ __('Set up your business') }}</h1>
        <p class="mt-1 text-slate-600">{{ __('This takes about two minutes and is done only once.') }}</p>

        @if ($errors->any())
            <div role="alert" class="mt-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                Please correct the highlighted fields below.
            </div>
        @endif

        <form method="POST" action="{{ route('setup.store') }}" class="mt-6 space-y-6">
            @csrf

            <section class="rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="font-semibold"><span class="mr-2 text-teal-700">1</span>{{ __('Business details') }} <span class="font-normal text-slate-500">· व्यवसायको विवरण</span></h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <x-field name="business_name" :label="__('Business name (as on your PAN certificate)')" required autofocus />
                    </div>
                    <x-field name="pan" :label="__('PAN / VAT number')" :hint="__('9 digits')" inputmode="numeric" maxlength="9" required />
                    <x-field name="address" :label="__('Address')" :hint="__('e.g. New Road, Kathmandu')" required />
                    <fieldset class="sm:col-span-2">
                        <legend class="text-sm font-medium text-slate-700">{{ __('Are you registered for VAT?') }}</legend>
                        <div class="mt-2 flex flex-wrap gap-6 text-sm">
                            <label class="flex items-center gap-2">
                                <input type="radio" name="vat_registered" value="1" class="accent-teal-700" @checked(old('vat_registered', '1') === '1')>
                                Yes — charge 13% VAT on taxable items
                            </label>
                            <label class="flex items-center gap-2">
                                <input type="radio" name="vat_registered" value="0" class="accent-teal-700" @checked(old('vat_registered') === '0')>
                                No — PAN only
                            </label>
                        </div>
                        @error('vat_registered') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </fieldset>
                </div>
                <p class="mt-4 rounded-md bg-slate-50 px-3 py-2 text-sm text-slate-600">
                    Fiscal year <strong class="text-slate-900">{{ $fiscalYear }}</strong> · today is {{ $todayBs }} BS.
                    Bill numbers start from 1 and restart automatically every Shrawan 1.
                </p>
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="font-semibold"><span class="mr-2 text-teal-700">2</span>{{ __('Type of business') }} <span class="font-normal text-slate-500">· व्यवसायको किसिम</span></h2>
                <p class="mt-1 text-sm text-slate-600">{{ __('This decides which tools appear on your dashboard. Pick the closest match.') }}</p>
                <fieldset class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    <legend class="sr-only">{{ __('Type of business') }}</legend>
                    @foreach ($categories as $category)
                        <label class="flex cursor-pointer flex-col rounded-md border border-slate-300 px-3 py-2 text-sm hover:border-teal-600 has-[:checked]:border-teal-700 has-[:checked]:bg-teal-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-teal-600">
                            <input type="radio" name="category" value="{{ $category->value }}" class="sr-only" @checked(old('category') === $category->value) required>
                            <span class="font-medium">{{ $category->label() }}</span>
                            <span class="text-xs text-slate-500">{{ $category->labelNe() }}</span>
                        </label>
                    @endforeach
                </fieldset>
                @error('category') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="font-semibold"><span class="mr-2 text-teal-700">3</span>{{ __('Your login') }} <span class="font-normal text-slate-500">· लगइन</span></h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-field name="owner_name" :label="__('Your name')" required />
                    <x-field name="email" :label="__('Email')" type="email" required />
                    <x-field name="password" :label="__('Password')" type="password" :hint="__('At least 8 characters')" required autocomplete="new-password" />
                    <x-field name="password_confirmation" :label="__('Repeat password')" type="password" required autocomplete="new-password" />
                </div>
            </section>

            <button class="w-full rounded-md bg-teal-700 px-4 py-3 text-base font-semibold text-white hover:bg-teal-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2 sm:w-auto">
                Finish setup
            </button>
        </form>
    </div>
</x-layouts.app>
