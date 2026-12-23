<x-layouts.app :title="__('Activity log').' — Bijak'">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <a href="{{ route('dashboard') }}" class="text-sm text-teal-700 hover:underline print:hidden">{{ __('← Dashboard') }}</a>
            <h1 class="mt-2 text-2xl font-semibold">{{ __('Activity log') }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('Every login, bill, print, return and IRD delivery, newest first. Entries cannot be changed or removed.') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2"><x-export-links route="reports.activity" />
        <button type="button" onclick="window.print()" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800 print:hidden">{{ __('Print') }}</button></div>
    </div>

    <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white" tabindex="0" role="region" aria-label="{{ __('Activity log table') }}">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-200 text-left text-slate-600">
                <tr>
                    <th class="px-3 py-2 font-medium">{{ __('Time') }}</th>
                    <th class="px-3 py-2 font-medium">{{ __('User') }}</th>
                    <th class="px-3 py-2 font-medium">{{ __('Action') }}</th>
                    <th class="px-3 py-2 font-medium">{{ __('Record') }}</th>
                    <th class="px-3 py-2 font-medium">{{ __('Details') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr>
                        <td class="whitespace-nowrap px-3 py-2 tabular-nums">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                        <td class="px-3 py-2">{{ $log->user?->name ?? __('System') }}</td>
                        <td class="px-3 py-2 font-medium">{{ $log->action }}</td>
                        <td class="whitespace-nowrap px-3 py-2">{{ $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '' }}</td>
                        <td class="px-3 py-2 text-slate-600">{{ $log->details() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-8 text-center text-slate-600">{{ __('Nothing recorded yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4 print:hidden">{{ $logs->links() }}</div>
</x-layouts.app>
