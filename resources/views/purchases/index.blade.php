<x-layouts.app :title="__('Purchases').' — Bijak'">
    <a href="{{ route('dashboard') }}" class="text-sm text-teal-700 hover:underline">{{ __('← Dashboard') }}</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">{{ __('Purchases') }} <span class="text-base font-normal text-slate-500">· खरिद</span></h1>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.purchase-book') }}" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100">{{ __('Purchase book') }}</a>
            <a href="{{ route('purchases.create') }}" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">{{ __('+ Enter a purchase') }}</a>
        </div>
    </div>
    @if (session('status'))
        <p role="status" class="mt-4 rounded-md bg-teal-50 px-4 py-3 text-sm text-teal-800">{{ session('status') }}</p>
    @endif
    @error('void')
        <p role="alert" class="mt-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</p>
    @enderror
    @error('reason')
        <p role="alert" class="mt-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-800">{{ __('Give a reason for voiding the purchase.') }}</p>
    @enderror

    @if ($purchases->isEmpty())
        <p class="mt-6 rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600">{{ __('No purchases entered yet.') }}</p>
    @else
        <div class="relative mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="border-b border-slate-200 text-left text-slate-600">
                    <tr>
                        <th class="px-3 py-2 font-medium">{{ __('Date (BS)') }}</th><th class="px-3 py-2 font-medium">{{ __('Supplier') }}</th><th class="px-3 py-2 font-medium">{{ __('Bill no') }}</th>
                        <th class="px-3 py-2 text-right font-medium">{{ __('VAT') }}</th><th class="px-3 py-2 text-right font-medium">{{ __('Total Rs') }}</th><th class="px-3 py-2 text-right font-medium">{{ __('Still owed') }}</th><th class="px-3 py-2"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($purchases as $purchase)
                        <tr @class(['text-slate-400 line-through' => $purchase->voided_at])>
                            <td class="whitespace-nowrap px-3 py-2">{{ $purchase->bill_date_bs }}</td>
                            <td class="px-3 py-2">{{ $purchase->supplier_name }} @if ($purchase->supplier_pan)<span class="text-slate-500">· {{ $purchase->supplier_pan }}</span>@endif</td>
                            <td class="px-3 py-2">{{ $purchase->bill_number }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format((float) $purchase->vat_amount, 2) }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format((float) $purchase->total_amount, 2) }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format($owed[$purchase->id] / 100, 2) }}</td>
                            <td class="px-3 py-2 text-right no-underline">
                                @if ($purchase->voided_at)
                                    <span class="inline-block no-underline">{{ __('Voided: :reason', ['reason' => $purchase->void_reason]) }}</span>
                                @else
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        @if ($owed[$purchase->id] > 0)
                                            <a href="{{ route('payments.create', ['direction' => 'made', 'purchase' => $purchase->id]) }}" class="font-medium text-teal-700 hover:underline">{{ __('Pay') }}</a>
                                        @endif
                                        @if (auth()->user()->isOwner())
                                        <details class="text-left">
                                            <summary class="cursor-pointer text-red-800">{{ __('Void') }}</summary>
                                            <form method="POST" action="{{ route('purchases.void', $purchase) }}" class="mt-2 flex gap-2">
                                                @csrf
                                                <label class="sr-only" for="void-{{ $purchase->id }}">{{ __('Reason for voiding') }}</label>
                                                <input id="void-{{ $purchase->id }}" name="reason" required maxlength="200" placeholder="{{ __('Reason') }}" autocomplete="off" class="w-40 rounded-md border border-slate-300 px-2 py-1">
                                                <button class="rounded-md bg-red-700 px-3 py-1 font-medium text-white">{{ __('Void') }}</button>
                                            </form>
                                        </details>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $purchases->links() }}</div>
    @endif
</x-layouts.app>
