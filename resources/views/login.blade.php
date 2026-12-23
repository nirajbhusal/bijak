<x-layouts.app title="Log in — Bijak">
    <div class="mx-auto max-w-sm rounded-lg border border-slate-200 bg-white p-6">
        <h1 class="text-xl font-semibold">Log in</h1>
        <form method="POST" action="{{ route('login') }}" class="mt-4 space-y-4">
            @csrf
            <x-field name="email" label="Email" type="email" required autofocus />
            <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="accent-teal-700"> Keep me logged in</label>
            <button class="w-full rounded-md bg-teal-700 px-4 py-2.5 font-semibold text-white hover:bg-teal-800">Log in</button>
        </form>
    </div>
</x-layouts.app>
