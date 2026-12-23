@php
    $money = fn (string $amount): string => number_format((float) $amount, 2);
    $isCreditNote = $bill->type === \App\Enums\DocumentType::CreditNote;
    $isDebitNote = $bill->type === \App\Enums\DocumentType::DebitNote;
    $isNote = $isCreditNote || $isDebitNote;
    $heading = $isCreditNote ? 'Credit Note' : ($isDebitNote ? 'Debit Note' : ($bill->abbreviated ? 'Abbreviated Tax Invoice' : ($bill->business->vat_registered ? 'Tax Invoice' : 'Invoice')));
    $noun = $isCreditNote ? 'Credit note' : ($isDebitNote ? 'Debit note' : 'Bill');
@endphp
<x-layouts.app title="{{ $noun }} #{{ $bill->number }} — Bijak">
    @if ($bill->business->print_layout === '80mm')
        <style>
            @media print {
                @page { size: 80mm auto; margin: 3mm; }
                article { max-width: 74mm !important; font-size: 10.5px; }
                article h1 { font-size: 14px; }
                article table, article dl { font-size: 10.5px; }
                article th:nth-child(4), article td:nth-child(4) { display: none; }
            }
        </style>
    @endif
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div class="flex items-center gap-3">
            <a href="{{ route('dashboard') }}" class="text-sm text-teal-700 hover:underline">{{ __('← Dashboard') }}</a>
            @if (session('status'))
                <span role="status" class="rounded-md bg-teal-50 px-3 py-1 text-sm text-teal-800">{{ session('status') }}</span>
            @endif
        </div>
        <div class="flex flex-wrap gap-3">
            <form method="POST" action="{{ route('bills.print', $bill) }}">
                @csrf
                <button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100">
                    {{ __($bill->print_count ? 'Print a copy' : 'Print') }}
                </button>
            </form>
            @if ($canReturn)
                <a href="{{ route('credit-notes.create', $bill) }}" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100">{{ __('Return items') }}</a>
            @endif
            @if ($bill->type === \App\Enums\DocumentType::Invoice && ! $bill->cancelled_at)
                <a href="{{ route('debit-notes.create', $bill) }}" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100">{{ __('Add a charge') }}</a>
                @if ($outstanding > 0)
                    <a href="{{ route('payments.create', ['direction' => 'received', 'bill' => $bill->id]) }}" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100">{{ __('Receive payment') }}</a>
                @endif
            @endif
            @if ($canCancel)
                <a href="{{ route('bills.cancel.create', $bill) }}" class="rounded-md border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-800 hover:bg-red-50">{{ __('Cancel bill') }}</a>
            @endif
            <a href="{{ route('bills.create') }}" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">{{ __('+ New bill') }}</a>
        </div>
    </div>

    <article class="mx-auto mt-6 max-w-3xl rounded-lg border border-slate-200 bg-white p-6 sm:p-8 print:mt-0 print:border-0 print:p-0" @if ($printLabel) data-print-now @endif>
        <header class="text-center">
            <h1 class="text-xl font-semibold">{{ $bill->business->name }}</h1>
            <p class="text-sm text-slate-600">{{ $bill->business->address }}@if ($bill->business->phone) · {{ $bill->business->phone }}@endif</p>
            <p class="text-sm">{{ $bill->business->vat_registered ? 'VAT' : 'PAN' }} No: {{ $bill->business->pan }}</p>
            <p class="mt-3 font-semibold uppercase tracking-wide">{{ $heading }}</p>
            @if ($bill->cancelled_at)
                <p class="mx-auto mt-2 w-fit border-2 border-red-700 px-3 py-1 text-sm font-bold uppercase tracking-wide text-red-700">Cancelled · {{ $bill->cancel_reason }}</p>
            @endif
            @if ($printLabel && $printLabel !== 'original')
                <p class="text-sm font-medium">{{ $printLabel }}</p>
            @endif
        </header>

        <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-1 text-sm">
            <div><dt class="inline text-slate-600">{{ $noun }} no:</dt> <dd class="inline font-medium">{{ $bill->number }}</dd></div>
            <div class="text-right"><dt class="inline text-slate-600">Transaction date:</dt> <dd class="inline font-medium">{{ $bill->issued_on_bs }} BS</dd> <span class="text-slate-500">({{ $bill->issued_on->format('Y-m-d') }})</span></div>
            <div><dt class="inline text-slate-600">Customer:</dt> <dd class="inline">{{ $bill->buyer_name ?: 'Cash customer' }}</dd></div>
            <div class="text-right"><dt class="inline text-slate-600">Issue date:</dt> <dd class="inline">{{ $bill->issued_on_bs }} BS</dd> <span class="text-slate-500">· FY {{ $bill->fiscal_year }}</span></div>
            @if ($isNote)
                <div><dt class="inline text-slate-600">Against bill no:</dt> <dd class="inline font-medium">{{ $bill->reference->number }}</dd> <span class="text-slate-500">({{ $bill->reference->issued_on_bs }} BS)</span></div>
                <div class="text-right"><dt class="inline text-slate-600">Reason:</dt> <dd class="inline">{{ $bill->reason }}</dd></div>
            @endif
            @if ($bill->buyer_address)
                <div class="col-span-2"><dt class="inline text-slate-600">Customer address:</dt> <dd class="inline">{{ $bill->buyer_address }}</dd></div>
            @endif
            @if ($bill->buyer_pan)
                <div><dt class="inline text-slate-600">Customer PAN:</dt> <dd class="inline">{{ $bill->buyer_pan }}</dd></div>
            @endif
            <div @class(['col-span-2' => ! $bill->buyer_pan, 'text-right' => $bill->buyer_pan])><dt class="inline text-slate-600">Payment:</dt> <dd class="inline">{{ ucfirst($bill->payment_mode) }}@if ($bill->payment_reference) · Txn {{ $bill->payment_reference }}@endif</dd></div>
        </dl>

        <table class="mt-6 w-full text-sm">
            <thead class="border-y border-slate-300 text-left text-slate-600">
                <tr>
                    <th class="py-2 pr-2 font-medium">#</th>
                    <th class="py-2 pr-2 font-medium">Item</th>
                    <th class="py-2 pr-2 text-right font-medium">Qty</th>
                    <th class="py-2 pr-2 text-right font-medium">Rate</th>
                    <th class="py-2 pr-2 text-right font-medium">Discount</th>
                    <th class="py-2 text-right font-medium">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($bill->lines as $line)
                    <tr>
                        <td class="py-2 pr-2 text-slate-500">{{ $loop->iteration }}</td>
                        <td class="py-2 pr-2">{{ $line->description }}@if ($line->tax_category !== 'taxable' && $bill->business->vat_registered) <span class="text-xs text-slate-500">({{ $line->tax_category === 'exempt' ? 'exempt' : 'zero rated' }})</span>@endif</td>
                        <td class="py-2 pr-2 text-right tabular-nums">{{ rtrim(rtrim($line->quantity, '0'), '.') }}</td>
                        <td class="py-2 pr-2 text-right tabular-nums">{{ $money($line->rate) }}</td>
                        <td class="py-2 pr-2 text-right tabular-nums">{{ $money($line->discount) }}</td>
                        <td class="py-2 text-right tabular-nums">{{ $money($line->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <dl class="ml-auto mt-4 flex w-full max-w-xs flex-col gap-1 border-t border-slate-300 pt-3 text-sm">
            <div class="flex justify-between"><dt class="text-slate-600">Discount</dt><dd class="tabular-nums">{{ $money($bill->discount_amount) }}</dd></div>
            @if ($bill->business->vat_registered)
                <div class="flex justify-between"><dt class="text-slate-600">Taxable amount</dt><dd class="tabular-nums">{{ $money($bill->taxable_amount) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-600">Non-taxable amount</dt><dd class="tabular-nums">{{ $money($bill->nonTaxableAmount()) }}</dd></div>
                @unless ($bill->abbreviated)
                    <div class="flex justify-between"><dt class="text-slate-600">VAT 13%</dt><dd class="tabular-nums">{{ $money($bill->vat_amount) }}</dd></div>
                @endunless
            @endif
            <div class="flex justify-between text-base font-semibold"><dt>Total Rs @if ($bill->abbreviated)<span class="text-xs font-normal text-slate-600">(including 13% VAT)</span>@endif</dt><dd class="tabular-nums">{{ $money($bill->total_amount) }}</dd></div>
        </dl>

        <p class="mt-4 text-sm"><span class="text-slate-600">In words:</span> {{ \App\Support\Money::inWords(\App\Support\Money::toPaisa($bill->total_amount)) }}</p>
        <p class="mt-12 ml-auto w-48 border-t border-slate-400 pt-1 text-center text-sm text-slate-600">Authorized Signature</p>

        @if ($debitNotes->isNotEmpty() || $payments->isNotEmpty())
            <section class="mt-6 rounded-md bg-slate-50 px-4 py-3 text-sm print:hidden">
                <h2 class="font-medium">Charges added and payments received</h2>
                <ul class="mt-1 flex flex-col gap-1">
                    @foreach ($debitNotes as $note)
                        <li class="flex justify-between gap-4">
                            <a href="{{ route('bills.show', $note) }}" class="text-teal-700 hover:underline">Debit note #{{ $note->number }} · {{ $note->issued_on_bs }} · {{ $note->reason }}</a>
                            <span class="tabular-nums">+ Rs {{ $money($note->total_amount) }}</span>
                        </li>
                    @endforeach
                    @foreach ($payments as $payment)
                        <li class="flex justify-between gap-4">
                            <a href="{{ route('payments.show', $payment) }}" class="text-teal-700 hover:underline">Receipt #{{ $payment->number }} · {{ $payment->paid_on_bs }}</a>
                            <span class="tabular-nums">Rs {{ $money($payment->amount) }} received</span>
                        </li>
                    @endforeach
                    <li class="flex justify-between gap-4 border-t border-slate-200 pt-1 font-medium"><span>Still owed</span><span class="tabular-nums">Rs {{ \App\Support\Money::format($outstanding) }}</span></li>
                </ul>
            </section>
        @endif

        @if ($isNote)
            <p class="mt-6 text-sm print:hidden"><a href="{{ route('bills.show', $bill->reference) }}" class="text-teal-700 hover:underline">View original bill #{{ $bill->reference->number }}</a></p>
        @elseif ($creditNotes->isNotEmpty())
            <section class="mt-6 rounded-md bg-amber-50 px-4 py-3 text-sm print:hidden">
                <h2 class="font-medium">Returns on this bill</h2>
                <ul class="mt-1 flex flex-col gap-1">
                    @foreach ($creditNotes as $note)
                        <li class="flex justify-between gap-4">
                            <a href="{{ route('bills.show', $note) }}" class="text-teal-700 hover:underline">Credit note #{{ $note->number }} · {{ $note->issued_on_bs }} · {{ $note->reason }}</a>
                            <span class="tabular-nums">− Rs {{ $money($note->total_amount) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <p class="mt-6 text-xs print:hidden"><a href="{{ route('bills.ubl', $bill) }}" class="text-teal-700 hover:underline">Download as UBL 2.1 XML</a></p>
        <p class="mt-2 text-xs text-slate-500 print:hidden">
            IRD status:
            @if ($bill->sync_status === 'synced')
                sent {{ $bill->synced_at?->format('Y-m-d H:i') }}
            @elseif ($bill->sync_status === 'uncertain')
                needs checking — the IRD may or may not have recorded this credit note
            @elseif ($bill->sync_status === 'unsupported')
                not sent — the IRD’s system has no entry for debit notes
            @else
                waiting to be sent
            @endif
            · printed {{ $bill->print_count }} {{ Str::plural('time', $bill->print_count) }}
        </p>
    </article>

    @if ($seal)
    <section class="mx-auto mt-4 max-w-3xl rounded-lg border border-slate-200 bg-white p-4 text-sm print:hidden" aria-labelledby="seal-heading">
        <h2 id="seal-heading" class="font-semibold">{{ __('Blockchain proof') }}</h2>
        <p class="mt-1 text-slate-600">{{ __('Fingerprint') }}: <span class="break-all font-mono text-xs">{{ $seal['fingerprint'] }}</span></p>
        @if (! $seal['anchor'])
            <p class="mt-1 text-slate-600">{{ __('Not sealed on Solana yet. New bills are sealed every hour when sealing is switched on.') }}</p>
        @elseif ($seal['matches'])
            <p class="mt-1 text-teal-800">{{ __('Sealed on Solana (:cluster) on :date. This bill still matches its seal.', ['cluster' => $seal['anchor']->cluster, 'date' => $seal['anchor']->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i')]) }}
                <a href="{{ $seal['anchor']->explorerUrl() }}" target="_blank" rel="noopener" class="font-medium underline">{{ __('See the transaction') }}</a></p>
            <details class="mt-2">
                <summary class="cursor-pointer text-teal-700">{{ __('Proof details') }}</summary>
                <p class="mt-2 text-slate-600">{{ __('Sealed root') }}: <span class="break-all font-mono text-xs">{{ $seal['anchor']->merkle_root }}</span></p>
                <p class="mt-1 text-slate-600">{{ __('Memo in the transaction') }}: <span class="break-all font-mono text-xs">{{ $seal['anchor']->memo() }}</span></p>
                @if ($seal['proof'])
                    <p class="mt-1 text-slate-600">{{ __('Path from this bill to the root') }}:</p>
                    <ol class="mt-1 list-decimal pl-5 font-mono text-xs break-all text-slate-600">@foreach ($seal['proof'] as [$side, $hash])<li>{{ $side }} {{ $hash }}</li>@endforeach</ol>
                @endif
            </details>
        @else
            <p role="alert" class="mt-1 font-medium text-red-800">{{ __('Warning: the bills in this seal no longer match what was written to Solana. A record has been changed outside Bijak.') }}</p>
        @endif
    </section>
    @endif
</x-layouts.app>
