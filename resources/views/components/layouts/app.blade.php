<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Bijak' }}</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased print:bg-white">
    <header class="border-b border-slate-200 bg-white print:hidden">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-3">
            <a href="/" class="flex items-center gap-2 text-lg font-semibold text-teal-700"><img src="/logo.svg" width="28" height="28" alt="">बीजक <span class="font-normal text-slate-500">Bijak</span></a>
            @auth
                <form method="POST" action="{{ route('logout') }}" class="flex items-center gap-3 text-sm">
                    @csrf
                    <a href="{{ route('help') }}" class="rounded-md px-2 py-1.5 font-medium text-teal-700 hover:bg-slate-100">Help</a>
                    <span class="text-slate-600">{{ auth()->user()->name }}</span>
                    <button class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-100">Log out</button>
                </form>
            @endauth
        </div>
    </header>
    <main class="mx-auto max-w-5xl px-4 py-8">
        {{ $slot }}
    </main>
</body>
</html>
