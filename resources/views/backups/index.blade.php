<x-layouts.app title="Backups — Bijak">
    <a href="{{ route('dashboard') }}" class="text-sm text-teal-700 hover:underline">← Dashboard</a>
    <div class="mt-2 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Backups <span class="text-base font-normal text-slate-500">· ब्याकअप</span></h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-600">A backup holds every bill, credit note and the activity log. One is made automatically every night. Download a copy regularly and keep it away from this computer, for as long as the law asks you to keep your accounts.</p>
        </div>
        <form method="POST" action="{{ route('backups.store') }}">
            @csrf
            <button class="rounded-md bg-teal-700 px-5 py-2.5 text-base font-semibold text-white hover:bg-teal-800">Back up now</button>
        </form>
    </div>
    @if (session('status'))
        <p role="status" class="mt-4 rounded-md bg-teal-50 px-4 py-3 text-sm text-teal-800">{{ session('status') }}</p>
    @endif

    <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-200 text-left text-slate-600">
                <tr><th class="px-3 py-2 font-medium">Made on</th><th class="px-3 py-2 font-medium">File</th><th class="px-3 py-2 text-right font-medium">Size</th><th class="px-3 py-2"><span class="sr-only">Download</span></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($backups as $backup)
                    <tr>
                        <td class="whitespace-nowrap px-3 py-2 tabular-nums">{{ date('Y-m-d H:i', $backup['created_at']) }}</td>
                        <td class="px-3 py-2">{{ $backup['name'] }}</td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ number_format(max(1, $backup['size'] / 1024)) }} KB</td>
                        <td class="px-3 py-2 text-right"><a href="{{ route('backups.download', $backup['name']) }}" class="font-medium text-teal-700 hover:underline">Download</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-3 py-8 text-center text-slate-600">No backups yet. Press “Back up now” to make the first one.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-4 text-sm text-slate-600">To restore a backup, see <a href="{{ route('help') }}#backup" class="text-teal-700 hover:underline">Help → Backup and restore</a>.</p>
</x-layouts.app>
