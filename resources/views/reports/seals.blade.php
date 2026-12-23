<x-layouts.app :title="__('Blockchain seals').' — Bijak'">
    <a href="{{ route('dashboard') }}" class="text-sm text-teal-700 hover:underline">{{ __('← Dashboard') }}</a>
    <h1 class="mt-2 text-2xl font-semibold">{{ __('Blockchain seals') }}</h1>
    <p class="mt-1 max-w-2xl text-sm text-slate-600">{{ __('Every hour Bijak combines the fingerprints of the new bills and the activity log into one hash and writes it to the Solana blockchain. Nobody can change that record, so it proves the bills were not rewritten afterwards. Only hashes are sent; no bill or customer details leave this computer.') }}</p>

    @if (! $configured)
        <p class="mt-4 rounded-md bg-amber-50 px-4 py-3 text-sm">{{ __('Sealing is switched off. To switch it on, see Help → Blockchain seals.') }}</p>
    @else
        <p class="mt-4 text-sm text-slate-600">{{ __('Network') }}: <strong>{{ $cluster }}</strong> · {{ __('Wallet') }}: <span class="break-all font-mono text-xs">{{ $address }}</span></p>
    @endif

    @if ($problems)
        <div role="alert" class="mt-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-semibold">{{ __('The records no longer match what was sealed.') }}</p>
            <ul class="mt-1 list-disc pl-5">@foreach ($problems as $problem)<li>{{ $problem }}</li>@endforeach</ul>
        </div>
    @elseif ($seals->isNotEmpty())
        <p role="status" class="mt-4 rounded-md bg-teal-50 px-4 py-3 text-sm text-teal-800">{{ __('Every sealed bill and activity log entry still matches its seal.') }}</p>
    @endif

    @if ($seals->isEmpty())
        <p class="mt-6 rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600">{{ __('Nothing has been sealed yet.') }}</p>
    @else
        <div class="relative mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white" tabindex="0" role="region" aria-label="{{ __('Blockchain seals') }}">
            <table class="w-full whitespace-nowrap text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr><th class="px-3 py-2 font-medium">{{ __('Time') }}</th><th class="px-3 py-2 text-right font-medium">{{ __('Bills') }}</th><th class="px-3 py-2 font-medium">{{ __('Network') }}</th><th class="px-3 py-2 font-medium">{{ __('Solana transaction') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($seals as $seal)
                        <tr>
                            <td class="px-3 py-2">{{ $seal->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i') }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ $seal->document_count }}</td>
                            <td class="px-3 py-2">{{ $seal->cluster }}</td>
                            <td class="px-3 py-2"><a href="{{ $seal->explorerUrl() }}" target="_blank" rel="noopener" class="font-mono text-xs text-teal-700 hover:underline">{{ substr($seal->signature, 0, 24) }}…</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $seals->links() }}</div>
    @endif
</x-layouts.app>
