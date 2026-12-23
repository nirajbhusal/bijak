@php($input = 'mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-base')
<x-layouts.app title="Items — Bijak">
    <a href="{{ route('dashboard') }}" class="text-sm text-teal-700 hover:underline">← Dashboard</a>
    <h1 class="mt-2 text-2xl font-semibold">Items <span class="text-base font-normal text-slate-500">· सामानको सूची</span></h1>
    <p class="mt-1 max-w-2xl text-sm text-slate-600">Save what you sell once. On a new bill, start typing the name, or type or scan the code, and the price and tax fill in.</p>
    @if (session('status'))
        <p role="status" class="mt-4 rounded-md bg-teal-50 px-4 py-3 text-sm text-teal-800">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ $editing ? route('items.update', $editing) : route('items.store') }}" class="mt-6 grid gap-4 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-6">
        @csrf
        @if ($editing) @method('PUT') @endif
        <h2 class="font-semibold sm:col-span-6">{{ $editing ? 'Edit '.$editing->name : 'Add an item' }}</h2>
        @foreach ([['name', 'Name', 'sm:col-span-2', 'text'], ['code', 'Code or barcode (optional)', 'sm:col-span-1', 'text'], ['unit', 'Unit', 'sm:col-span-1', 'text'], ['price', 'Price (Rs)', 'sm:col-span-1', 'decimal']] as [$field, $label, $span, $mode])
            <div class="{{ $span }}">
                <label for="{{ $field }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
                <input id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $editing?->$field ?? ($field === 'unit' ? 'pcs' : '')) }}" @if (in_array($field, ['name', 'price'])) required @endif inputmode="{{ $mode }}" autocomplete="off" class="{{ $input }}" @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                @error($field)<p id="{{ $field }}-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <div class="sm:col-span-1">
            <label for="tax_category" class="block text-sm font-medium text-slate-700">Tax</label>
            <select id="tax_category" name="tax_category" class="{{ $input }}">
                @foreach (($vatRegistered ? ['taxable' => 'VAT 13%'] : []) + ['exempt' => 'Exempt', 'zero_rated' => 'Zero rated'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('tax_category', $editing?->tax_category) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-3 sm:col-span-6">
            <button class="rounded-md bg-teal-700 px-5 py-2.5 text-base font-semibold text-white hover:bg-teal-800">{{ $editing ? 'Save changes' : 'Save item' }}</button>
            @if ($editing)<a href="{{ route('items.index') }}" class="rounded-md border border-slate-300 bg-white px-5 py-2.5 text-base font-medium hover:bg-slate-100">Cancel</a>@endif
        </div>
    </form>

    @if ($items->isEmpty())
        <p class="mt-6 rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600">No items saved yet.</p>
    @else
        <div class="relative mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="border-b border-slate-200 text-left text-slate-600">
                    <tr><th class="px-3 py-2 font-medium">Name</th><th class="px-3 py-2 font-medium">Code</th><th class="px-3 py-2 font-medium">Unit</th><th class="px-3 py-2 font-medium">Tax</th><th class="px-3 py-2 text-right font-medium">Price Rs</th><th class="px-3 py-2"><span class="sr-only">Actions</span></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($items as $item)
                        <tr>
                            <td class="px-3 py-2 font-medium">{{ $item->name }}</td><td class="px-3 py-2">{{ $item->code ?: '—' }}</td><td class="px-3 py-2">{{ $item->unit }}</td>
                            <td class="px-3 py-2">{{ ['taxable' => 'VAT 13%', 'exempt' => 'Exempt', 'zero_rated' => 'Zero rated'][$item->tax_category] ?? $item->tax_category }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format((float) $item->price, 2) }}</td>
                            <td class="px-3 py-2">
                                <div class="flex justify-end gap-3">
                                    <a href="{{ route('items.index', ['edit' => $item->id]) }}" class="font-medium text-teal-700 hover:underline">Edit<span class="sr-only"> {{ $item->name }}</span></a>
                                    @if (auth()->user()->isOwner())
                                        <form method="POST" action="{{ route('items.destroy', $item) }}">@csrf @method('DELETE')<button class="text-red-800 hover:underline">Remove<span class="sr-only"> {{ $item->name }}</span></button></form>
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
