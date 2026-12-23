@php($input = 'mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-base')
<x-layouts.app :title="__('Customers').' — Bijak'">
    <a href="{{ route('dashboard') }}" class="text-sm text-teal-700 hover:underline">{{ __('← Dashboard') }}</a>
    <h1 class="mt-2 text-2xl font-semibold">{{ __('Customers') }} <span class="text-base font-normal text-slate-500">· ग्राहक</span></h1>
    <p class="mt-1 max-w-2xl text-sm text-slate-600">{{ __('Save regular customers once. On a new bill, start typing the name and the PAN and address fill in.') }}</p>
    @if (session('status'))
        <p role="status" class="mt-4 rounded-md bg-teal-50 px-4 py-3 text-sm text-teal-800">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ $editing ? route('customers.update', $editing) : route('customers.store') }}" class="mt-6 grid gap-4 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-4">
        @csrf
        @if ($editing) @method('PUT') @endif
        <h2 class="font-semibold sm:col-span-4">{{ $editing ? __('Edit :name', ['name' => $editing->name]) : __('Add a customer') }}</h2>
        @foreach ([['name', 'Name', 'text'], ['pan', 'PAN (optional)', 'numeric'], ['address', 'Address (optional)', 'text'], ['phone', 'Phone (optional)', 'tel']] as [$field, $label, $mode])
            <div>
                <label for="{{ $field }}" class="block text-sm font-medium text-slate-700">{{ __($label) }}</label>
                <input id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $editing?->$field) }}" @if ($field === 'name') required @endif @if ($field === 'pan') maxlength="9" @endif inputmode="{{ $mode }}" autocomplete="off" class="{{ $input }}" @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                @error($field)<p id="{{ $field }}-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <div class="flex gap-3 sm:col-span-4">
            <button class="rounded-md bg-teal-700 px-5 py-2.5 text-base font-semibold text-white hover:bg-teal-800">{{ __($editing ? 'Save changes' : 'Save customer') }}</button>
            @if ($editing)<a href="{{ route('customers.index') }}" class="rounded-md border border-slate-300 bg-white px-5 py-2.5 text-base font-medium hover:bg-slate-100">{{ __('Cancel') }}</a>@endif
        </div>
    </form>

    @if ($customers->isEmpty())
        <p class="mt-6 rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600">{{ __('No customers saved yet.') }}</p>
    @else
        <div class="relative mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="border-b border-slate-200 text-left text-slate-600">
                    <tr><th class="px-3 py-2 font-medium">{{ __('Name') }}</th><th class="px-3 py-2 font-medium">{{ __('PAN') }}</th><th class="px-3 py-2 font-medium">{{ __('Address') }}</th><th class="px-3 py-2 font-medium">{{ __('Phone') }}</th><th class="px-3 py-2"><span class="sr-only">{{ __('Actions') }}</span></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($customers as $customer)
                        <tr>
                            <td class="px-3 py-2 font-medium">{{ $customer->name }}</td><td class="px-3 py-2">{{ $customer->pan ?: '—' }}</td><td class="px-3 py-2">{{ $customer->address ?: '—' }}</td><td class="px-3 py-2">{{ $customer->phone ?: '—' }}</td>
                            <td class="px-3 py-2">
                                <div class="flex justify-end gap-3">
                                    <a href="{{ route('customers.index', ['edit' => $customer->id]) }}" class="font-medium text-teal-700 hover:underline">{{ __('Edit') }}<span class="sr-only"> {{ $customer->name }}</span></a>
                                    @if (auth()->user()->isOwner())
                                        <form method="POST" action="{{ route('customers.destroy', $customer) }}">@csrf @method('DELETE')<button class="text-red-800 hover:underline">{{ __('Remove') }}<span class="sr-only"> {{ $customer->name }}</span></button></form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
