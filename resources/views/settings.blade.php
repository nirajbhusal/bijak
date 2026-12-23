<x-layouts.app :title="__('Settings').' — Bijak'">
    <a href="{{ route('dashboard') }}" class="text-sm text-teal-700 hover:underline">{{ __('← Dashboard') }}</a>
    <h1 class="mt-2 text-2xl font-semibold">{{ __('Settings') }} <span class="text-base font-normal text-slate-500">· सेटिङ</span></h1>
    @if (session('status'))
        <p role="status" class="mt-4 rounded-md bg-teal-50 px-4 py-3 text-sm text-teal-800">{{ session('status') }}</p>
    @endif
    <form method="POST" action="{{ route('settings.update') }}" class="mt-6 grid max-w-xl gap-4">
        @csrf @method('PUT')
        <dl class="rounded-md bg-slate-100 px-4 py-3 text-sm">
            <div><dt class="inline text-slate-600">{{ __('Business:') }}</dt> <dd class="inline font-medium">{{ $business->name }}</dd></div>
            <div><dt class="inline text-slate-600">{{ __('PAN:') }}</dt> <dd class="inline font-medium">{{ $business->pan }}</dd> · {{ __($business->vat_registered ? 'VAT registered' : 'PAN only') }}</div>
            <p class="mt-1 text-xs text-slate-500">{{ __('The name, PAN and VAT status are printed on every bill already issued, so they cannot be changed here.') }}</p>
        </dl>
        <div>
            <label for="address" class="block text-sm font-medium text-slate-700">{{ __('Address') }}</label>
            <input id="address" name="address" value="{{ old('address', $business->address) }}" required autocomplete="street-address" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-base">
            @error('address')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="phone" class="block text-sm font-medium text-slate-700">{{ __('Phone (optional, printed on bills)') }}</label>
            <input id="phone" name="phone" value="{{ old('phone', $business->phone) }}" inputmode="tel" autocomplete="tel" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-base">
        </div>
        <fieldset>
            <legend class="text-sm font-medium text-slate-700">{{ __('Bill paper') }}</legend>
            @foreach ($layouts as $value => $label)
                <label class="mt-2 flex items-center gap-2 text-base"><input type="radio" name="print_layout" value="{{ $value }}" @checked(old('print_layout', $business->print_layout) === $value) class="size-4 border-slate-400 text-teal-700"> {{ __($label) }}</label>
            @endforeach
        </fieldset>
        <div><button class="rounded-md bg-teal-700 px-5 py-2.5 text-base font-semibold text-white hover:bg-teal-800">{{ __('Save settings') }}</button></div>
    </form>
</x-layouts.app>
