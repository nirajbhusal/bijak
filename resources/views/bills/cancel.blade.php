<x-layouts.app title="Cancel bill #{{ $bill->number }} — Bijak">
    <a href="{{ route('bills.show', $bill) }}" class="text-sm text-teal-700 hover:underline">{{ __('← Back to bill #:n', ['n' => $bill->number]) }}</a>
    <h1 class="mt-2 text-2xl font-semibold">{{ __('Cancel bill #:n', ['n' => $bill->number]) }}</h1>
    <div class="mt-4 max-w-xl rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
        <p>{{ __('Cancelling cannot be undone. The bill keeps its number and stays in your records, marked as cancelled. A credit note for the full Rs :amount is issued and sent to the IRD.', ['amount' => number_format((float) $bill->total_amount, 2)]) }}</p>
        <p class="mt-2"><a href="{{ route('credit-notes.create', $bill) }}" class="font-medium underline">{{ __('If only some items came back, use “Return items” instead.') }}</a></p>
    </div>
    <form method="POST" action="{{ route('bills.cancel.store', $bill) }}" class="mt-6 max-w-xl">
        @csrf
        <label for="reason" class="block text-sm font-medium text-slate-700">{{ __('Reason for cancelling') }}</label>
        <input id="reason" name="reason" value="{{ old('reason') }}" required maxlength="200" autocomplete="off"
            @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror
            class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 text-base">
        @error('reason')
            <p id="reason-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
        <div class="mt-5 flex gap-3">
            <button class="rounded-md bg-red-700 px-5 py-2.5 text-base font-semibold text-white hover:bg-red-800">{{ __('Cancel this bill') }}</button>
            <a href="{{ route('bills.show', $bill) }}" class="rounded-md border border-slate-300 bg-white px-5 py-2.5 text-base font-medium hover:bg-slate-100">{{ __('Keep the bill') }}</a>
        </div>
    </form>
</x-layouts.app>
