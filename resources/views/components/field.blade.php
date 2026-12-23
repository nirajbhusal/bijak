@props(['name', 'label', 'hint' => null, 'type' => 'text'])
<div>
    <label for="{{ $name }}" class="block text-sm font-medium text-slate-700">{{ __($label) }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name) }}" @endif
        {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-md border px-3 py-2 text-base shadow-sm focus:border-teal-600 focus:outline-none focus:ring-1 focus:ring-teal-600 '.($errors->has($name) ? 'border-red-500' : 'border-slate-300')]) }}
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
    @if ($hint)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $name }}-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
