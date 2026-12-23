@php
    $isCreditNotes = $type === \App\Enums\DocumentType::CreditNote;
    $isDebitNotes = $type === \App\Enums\DocumentType::DebitNote;
    $isNotes = $isCreditNotes || $isDebitNotes;
    $titles = ['invoice' => 'Bills', 'credit_note' => 'Credit notes', 'debit_note' => 'Debit notes'];
@endphp
<x-layouts.app title="{{ $titles[$type->value] }} — Bijak">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-4">
            <h1 class="text-2xl font-semibold">{{ __($titles[$type->value]) }}</h1>
            @foreach ($titles as $value => $title)
                @unless ($value === $type->value)
                    <a href="{{ route('bills.index', $value === 'invoice' ? [] : ['type' => $value]) }}" class="text-sm text-teal-700 hover:underline">{{ __('Show '.strtolower($title)) }}</a>
                @endunless
            @endforeach
        </div>
        <a href="{{ route('bills.create') }}" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">{{ __('+ New bill') }}</a>
    </div>

    @if ($bills->isEmpty())
        <p class="mt-6 rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600">{{ $isCreditNotes ? 'No credit notes yet. Open a bill and choose “Return items” to issue one.' : ($isDebitNotes ? 'No debit notes yet. Open a bill and choose “Add a charge” to issue one.' : 'No bills yet. Issue your first one.') }}</p>
    @else
        <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="border-b border-slate-200 text-left text-slate-600">
                    <tr>
                        <th class="px-4 py-2 font-medium">{{ __($isCreditNotes ? 'Credit note no' : ($isDebitNotes ? 'Debit note no' : 'Bill no')) }}</th>
                        <th class="px-4 py-2 font-medium">{{ __('Date (BS)') }}</th>
                        <th class="px-4 py-2 font-medium">{{ __('Customer') }}</th>
                        <th class="px-4 py-2 font-medium">{{ __('IRD') }}</th>
                        <th class="px-4 py-2 text-right font-medium">{{ __('Total Rs') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($bills as $bill)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2"><a href="{{ route('bills.show', $bill) }}" class="font-medium text-teal-700 hover:underline">{{ $bill->fiscal_year }} / {{ $bill->number }}</a>@if ($isNotes) <span class="text-slate-500">for bill {{ $bill->reference->number }}</span>@endif</td>
                            <td class="px-4 py-2">{{ $bill->issued_on_bs }}</td>
                            <td class="px-4 py-2">{{ $bill->buyer_name ?: __('Cash customer') }}</td>
                            <td class="px-4 py-2">{{ __($bill->sync_status === 'synced' ? 'Sent' : ($bill->sync_status === 'unsupported' ? 'Not sent' : 'Waiting')) }}</td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ number_format((float) $bill->total_amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $bills->links() }}</div>
    @endif
</x-layouts.app>
