@props(['action', 'what'])
@if (auth()->user()->isOwner())
<details class="mx-auto mt-6 max-w-2xl text-sm print:hidden">
    <summary class="cursor-pointer text-red-800">{{ __('Void this :what', ['what' => __($what)]) }}</summary>
    <form method="POST" action="{{ $action }}" class="mt-3 flex flex-wrap items-end gap-2">
        @csrf
        <div>
            <label for="reason" class="block text-slate-700">{{ __('Reason (voiding cannot be undone)') }}</label>
            <input id="reason" name="reason" required maxlength="200" autocomplete="off" class="mt-1 w-72 max-w-full rounded-md border border-slate-300 px-3 py-2 text-base">
        </div>
        <button class="rounded-md bg-red-700 px-4 py-2 font-semibold text-white hover:bg-red-800">{{ __('Void') }}</button>
    </form>
    @error('reason')
        <p class="mt-1 text-red-700">{{ $message }}</p>
    @enderror
</details>
@endif
