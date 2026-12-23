@props(['route', 'params' => []])
<div class="flex flex-wrap items-center gap-2 print:hidden">
    <span class="text-sm text-slate-600">{{ __('Download:') }}</span>
    @foreach (\App\Support\TableExport::FORMATS as $format => $label)
        <a href="{{ route($route, $params + ['format' => $format]) }}" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium hover:bg-slate-100">{{ __($label) }}</a>
    @endforeach
</div>
